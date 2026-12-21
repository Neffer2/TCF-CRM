<?php

namespace App\Http\Controllers;

use App\Models\OrdenCompra;

use Dompdf\Dompdf;
use Illuminate\Support\Facades\View;

class ProductorController extends Controller
{

    /*
    |--------------------------------------------------------------------------
    | ProductorController
    |--------------------------------------------------------------------------
    | This controller is responsible for managing lider de productor actions and views.
    */

    public function index()
    {
        return view('productor.index');
    }

    public function showRemision($orden){
        return view('productor.remision.index', ['orden' => $orden]);
    }

    public function showConsumidos(){
        return view('productor.consumidos.index');
    }

    public function ShowAnticipo($anticipo_id = null) {
        return view('productor.anticipos.anticipo', ['anticipo_id' => $anticipo_id]);
    }

    public function showListaAnticipos($anticipo_id = null) {
        return view('productor.anticipos.index', compact('anticipo_id'));
    }

    public function showOCEmpleados()
    {
        return view('productor.ordenes.empleado');
    }

}
