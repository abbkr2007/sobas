<?php

namespace App\View\Components;

use Illuminate\View\Component;

class AppLayout extends Component
{
    public $layout, $dir, $assets, $title;

    public function __construct($layout = '', $dir = false, $assets = [], $title = 'Admissions portal')
    {
        $this->layout = $layout;
        $this->dir = $dir;
        $this->assets = $assets;
        $this->title = $title;
    }

    /**
     * Get the view / contents that represents the component.
     *
     * @return \Illuminate\View\View
     */
    public function render()
    {
        $layout = $this->layout ?: (auth()->check() ? 'portal' : 'dashboard');

        switch($layout){
            case 'horizontal':
                return view('layouts.dashboard.horizontal');
            break;
            case 'dualhorizontal':
                return view('layouts.dashboard.dual-horizontal');
            break;
            case 'dualcompact':
                return view('layouts.dashboard.dual-compact');
            break;
            case 'boxed':
                return view('layouts.dashboard.boxed');
            break;
            case 'boxedfancy':
                return view('layouts.dashboard.boxed-fancy');
            break;
            case 'simple':
                return view('layouts.dashboard.simple');
            break;
            case 'portal':
                return view('layouts.dashboard.portal');
            default:
                return view('layouts.dashboard.dashboard');
            break;
        }
    }
}
