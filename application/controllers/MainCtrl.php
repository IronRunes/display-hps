<?php

namespace Loom73\Weave\Controllers;
use Loom73\Woodframe\Ctrl;
class MainCtrl extends Ctrl
{

    public function __construct($model, $controller, $method)
    {
        parent::__construct($model, $controller, $method);
    }

    public function index(): void
    {
       $this->set('title', "Display Manager");
       $this->set('meta_description', "Display manager for Hotel Ponte Sisto");
    }

    public function help(): void
    {
        $this->set('title', "Guida");
        $this->set('meta_description', "Guida all'uso del CMS");
    }



}