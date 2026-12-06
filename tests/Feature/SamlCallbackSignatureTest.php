<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OneLogin\Saml2\Utils;
use Tests\TestCase;

/**
 * Test de bout en bout du retour de Keycloak (POST /login/saml2callback) avec
 * de VRAIES reponses SAML signees (cle/certificat generes pour le test), en
 * mode strict : verifie que le paquet rootinc (abandonne depuis 2021) valide
 * bien la signature sous Laravel 12 / PHP actuel, et surtout que les
 * reponses falsifiees, non signees, signees par une autre cle ou expirees
 * sont refusees sans jamais connecter personne.
 *
 * La bibliotheque SAML lit $_POST et $_SERVER (pas la requete Laravel) : on
 * les renseigne a la main, et on les remet a zero apres chaque test.
 */
class SamlCallbackSignatureTest extends TestCase
{
    use RefreshDatabase;

    private const ACS = 'http://localhost/login/saml2callback';
    private const SP_ENTITY = 'http://localhost/saml2/metadata';
    private const IDP_ENTITY = 'https://sso.exemple.be/realms/henallux';

    private array $serverBackup = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (! function_exists('openssl_pkey_new')) {
            $this->markTestSkipped('Extension openssl indisponible.');
        }

        $this->serverBackup = $_SERVER;

        $_SERVER['HTTP_HOST'] = 'localhost';
        $_SERVER['SERVER_NAME'] = 'localhost';
        $_SERVER['SERVER_PORT'] = '80';
        $_SERVER['REQUEST_URI'] = '/login/saml2callback';
        unset($_SERVER['HTTPS']);
    }

    protected function tearDown(): void
    {
        $_POST = [];
        $_SERVER = $this->serverBackup;

        parent::tearDown();
    }

    /** @return array{key: string, cert: string} */
    private function makeKeyPair(): array
    {
        // PHP sous Windows n'a pas de openssl.cnf par defaut : on en ecrit un
        // minimal (suffisant pour generer une cle et un certificat de test).
        $cnf = sys_get_temp_dir().DIRECTORY_SEPARATOR.'henallux-test-openssl.cnf';
        file_put_contents($cnf, "[req]\ndistinguished_name = req_dn\n[req_dn]\n");

        $config = [
            'config' => $cnf,
            'digest_alg' => 'sha256',
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];

        $key = openssl_pkey_new($config);
        if ($key === false) {
            $this->markTestSkipped('openssl_pkey_new indisponible : '.openssl_error_string());
        }

        $csr = openssl_csr_new(['commonName' => 'idp-test'], $key, $config);
        $cert = $csr ? openssl_csr_sign($csr, null, $key, 1, $config) : false;
        if ($cert === false) {
            $this->markTestSkipped('openssl_csr_sign indisponible : '.openssl_error_string());
        }

        openssl_pkey_export($key, $privateKey, null, $config);
        openssl_x509_export($cert, $certPem);

        return ['key' => $privateKey, 'cert' => $certPem];
    }

    private function configureIdp(string $certPem): void
    {
        $body = trim(preg_replace('/-----(BEGIN|END) CERTIFICATE-----|\s+/', '', $certPem));

        config([
            'app.url' => 'http://localhost',
            'saml2.strict' => true,
            'saml2.proxy_vars' => false,
            'saml2.sp.entity_id' => self::SP_ENTITY,
            'saml2.sp.sso' => self::ACS,
            'saml2.sp.slo' => 'http://localhost/logout/saml2callback',
            'saml2.idp.entity_id' => self::IDP_ENTITY,
            'saml2.idp.sso' => self::IDP_ENTITY.'/protocol/saml',
            'saml2.idp.slo' => self::IDP_ENTITY.'/protocol/saml',
            'saml2.idp.x509' => $body,
        ]);
    }

    private function samlResponse(string $email, array $keyPair, int $expiresIn = 300, bool $sign = true, string $audience = self::SP_ENTITY): string
    {
        $now = gmdate('Y-m-d\TH:i:s\Z');
        $notBefore = gmdate('Y-m-d\TH:i:s\Z', time() - 300);
        $notOnOrAfter = gmdate('Y-m-d\TH:i:s\Z', time() + $expiresIn);
        $acs = self::ACS;
        $idp = self::IDP_ENTITY;

        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<samlp:Response xmlns:samlp="urn:oasis:names:tc:SAML:2.0:protocol" xmlns:saml="urn:oasis:names:tc:SAML:2.0:assertion" ID="_resp_test" Version="2.0" IssueInstant="{$now}" Destination="{$acs}">
  <saml:Issuer>{$idp}</saml:Issuer>
  <samlp:Status><samlp:StatusCode Value="urn:oasis:names:tc:SAML:2.0:status:Success"/></samlp:Status>
  <saml:Assertion ID="_assertion_test" Version="2.0" IssueInstant="{$now}">
    <saml:Issuer>{$idp}</saml:Issuer>
    <saml:Subject>
      <saml:NameID Format="urn:oasis:names:tc:SAML:2.0:nameid-format:persistent">identifiant-opaque-123</saml:NameID>
      <saml:SubjectConfirmation Method="urn:oasis:names:tc:SAML:2.0:cm:bearer">
        <saml:SubjectConfirmationData NotOnOrAfter="{$notOnOrAfter}" Recipient="{$acs}"/>
      </saml:SubjectConfirmation>
    </saml:Subject>
    <saml:Conditions NotBefore="{$notBefore}" NotOnOrAfter="{$notOnOrAfter}">
      <saml:AudienceRestriction><saml:Audience>{$audience}</saml:Audience></saml:AudienceRestriction>
    </saml:Conditions>
    <saml:AuthnStatement AuthnInstant="{$now}" SessionIndex="_session_test">
      <saml:AuthnContext><saml:AuthnContextClassRef>urn:oasis:names:tc:SAML:2.0:ac:classes:Password</saml:AuthnContextClassRef></saml:AuthnContext>
    </saml:AuthnStatement>
    <saml:AttributeStatement>
      <saml:Attribute Name="email"><saml:AttributeValue>{$email}</saml:AttributeValue></saml:Attribute>
      <saml:Attribute Name="firstName"><saml:AttributeValue>Marie</saml:AttributeValue></saml:Attribute>
      <saml:Attribute Name="lastName"><saml:AttributeValue>Robert</saml:AttributeValue></saml:Attribute>
    </saml:AttributeStatement>
  </saml:Assertion>
</samlp:Response>
XML;

        if ($sign) {
            $xml = Utils::addSign($xml, $keyPair['key'], $keyPair['cert']);
        }

        return base64_encode($xml);
    }

    private function postToCallback(string $samlResponse): \Illuminate\Testing\TestResponse
    {
        $_POST = ['SAMLResponse' => $samlResponse];

        return $this->post(route('saml2.callback'), ['SAMLResponse' => $samlResponse]);
    }

    public function test_a_validly_signed_response_logs_in_an_existing_account(): void
    {
        $idp = $this->makeKeyPair();
        $this->configureIdp($idp['cert']);
        $professeur = User::factory()->create(['email' => 'marie.robert@henallux.be']);

        $response = $this->postToCallback($this->samlResponse('marie.robert@henallux.be', $idp));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($professeur);
    }

    public function test_a_validly_signed_response_for_an_unknown_account_asks_to_complete_the_profile(): void
    {
        $idp = $this->makeKeyPair();
        $this->configureIdp($idp['cert']);

        $response = $this->postToCallback($this->samlResponse('nouveau.prof@henallux.be', $idp));

        $response->assertRedirect(route('sso.complete-profile'));
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'nouveau.prof@henallux.be']);
    }

    public function test_a_validly_signed_response_for_another_domain_is_refused(): void
    {
        $idp = $this->makeKeyPair();
        $this->configureIdp($idp['cert']);

        $response = $this->postToCallback($this->samlResponse('quelquun@gmail.com', $idp));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_a_response_signed_with_another_key_is_refused(): void
    {
        $idp = $this->makeKeyPair();
        $attacker = $this->makeKeyPair();
        $this->configureIdp($idp['cert']);
        User::factory()->create(['email' => 'marie.robert@henallux.be']);

        $response = $this->postToCallback($this->samlResponse('marie.robert@henallux.be', $attacker));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_an_unsigned_response_is_refused(): void
    {
        $idp = $this->makeKeyPair();
        $this->configureIdp($idp['cert']);
        User::factory()->create(['email' => 'marie.robert@henallux.be']);

        $response = $this->postToCallback($this->samlResponse('marie.robert@henallux.be', $idp, sign: false));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_tampered_response_is_refused(): void
    {
        $idp = $this->makeKeyPair();
        $this->configureIdp($idp['cert']);
        User::factory()->create(['email' => 'victime@henallux.be']);

        $signedFor = base64_decode($this->samlResponse('marie.robert@henallux.be', $idp));
        $tampered = base64_encode(str_replace('marie.robert@henallux.be', 'victime@henallux.be', $signedFor));

        $response = $this->postToCallback($tampered);

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_an_expired_response_is_refused_in_strict_mode(): void
    {
        $idp = $this->makeKeyPair();
        $this->configureIdp($idp['cert']);
        User::factory()->create(['email' => 'marie.robert@henallux.be']);

        $response = $this->postToCallback($this->samlResponse('marie.robert@henallux.be', $idp, expiresIn: -3600));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_response_meant_for_another_service_is_refused_in_strict_mode(): void
    {
        $idp = $this->makeKeyPair();
        $this->configureIdp($idp['cert']);
        User::factory()->create(['email' => 'marie.robert@henallux.be']);

        $response = $this->postToCallback($this->samlResponse('marie.robert@henallux.be', $idp, audience: 'https://autre-service.exemple.be'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
