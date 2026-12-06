<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\StatisticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatisticsController extends Controller
{
    /**
     * Tailles de page proposées pour le tableau "Détail par évènement", afin
     * que la page de statistiques ne s'étende pas indéfiniment quand le
     * nombre d'évènements grandit.
     */
    private const EVENTS_PER_PAGE_OPTIONS = [5, 10, 25, 50];

    private const DEFAULT_EVENTS_PER_PAGE = 5;

    public function __construct(private readonly StatisticsService $statistics)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Event::class);

        $eventsPerPage = $request->integer('par_page');

        if (! in_array($eventsPerPage, self::EVENTS_PER_PAGE_OPTIONS, true)) {
            $eventsPerPage = self::DEFAULT_EVENTS_PER_PAGE;
        }

        return view('admin.statistics.index', array_merge(
            $this->statistics->overview($eventsPerPage),
            [
                'eventsPerPage' => $eventsPerPage,
                'eventsPerPageOptions' => self::EVENTS_PER_PAGE_OPTIONS,
            ]
        ));
    }
}
