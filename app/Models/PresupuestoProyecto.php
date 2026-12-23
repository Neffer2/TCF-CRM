<?php

namespace App\Models;
 
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PresupuestoProyecto extends Model
{ 
    use HasFactory; 
    protected $table = "presupuesto_proyecto";
    protected $fillable = [
        'notificacion_actualizacion'
    ];

 
    public function gestion(){ 
        return $this->hasOne(GestionComercial::class, 'id', 'id_gestion'); 
    } 

    public function baseComercial(){ 
        return $this->hasOne(Base_comercial::class, 'id_gestion', 'id_gestion'); 
    } 
   
    public function estado(){
        return $this->hasOne(EstadosPresupuesto::class, 'id', 'estado_id');
    }
 
    public function presupuestoItems(){
        return $this->hasMany(ItemPresupuesto::class, 'presupuesto_id', 'id');
    } 

    public function ordenesCompra(){
        return $this->hasMany(OrdenCompra::class, 'presupuesto_id', 'id'); 
    }

    public function ordenesJuridicasPendientes(){
        return $this->ordenesCompra()
            ->where('tipo_oc', 1)
            ->whereNotIn('estado_id', [5, 6]);
    }

    public function productor_info(){
        return $this->hasOne(User::class, 'id', 'productor');
    }
} 
