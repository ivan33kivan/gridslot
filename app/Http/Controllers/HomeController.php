<?php

namespace App\Http\Controllers;

use App\Support\TestData;

class HomeController extends Controller
{
    // Головна сторінка: три найближчі заїзди
    public function index()
    {
        $items = array_slice(TestData::items(), 0, 3);

        return view('home', compact('items'));
    }
}