<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Oferta extends Model
{
    protected $connection = 'mysql';

    protected $fillable = [
        'convocatoria_id',
        'sede_id',
        'cargo_id',
        'carrera',
        'detalle_requisitos',
        'requisitos_config',
        'vacantes',
    ];

    protected $casts = [
        'requisitos_config' => 'array',
    ];

    public function convocatoria()
    {
        return $this->belongsTo(Convocatoria::class);
    }

    public function sede()
    {
        return $this->belongsTo(Sede::class, 'sede_id', 'id_sede');
    }

    public function cargo()
    {
        return $this->belongsTo(Cargo::class);
    }

    public function postulaciones()
    {
        return $this->hasMany(Postulacion::class);
    }
}
