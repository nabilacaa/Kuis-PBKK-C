<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Services\BookingService;

class HomeController extends BaseController
{
    public function index(): string
    {
        (new BookingService())->releaseExpiredBookings();

        $keyword    = trim((string) $this->request->getGet('q'));
        $categoryId = (int) $this->request->getGet('category');

        $categories = (new EventCategoryModel())->orderBy('category_name', 'ASC')->findAll();
        $events     = (new EventModel())->getPublishedCatalog($keyword, $categoryId);

        return view('public/home', [
            'title'      => 'TIKETIN – Online Ticket Booking & Management System',
            'categories' => $categories,
            'events'     => $events,
            'keyword'    => $keyword,
            'categoryId' => $categoryId,
        ]);
    }
}
