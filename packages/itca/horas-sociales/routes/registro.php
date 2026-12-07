<?php

/*
 Rutas del registro diario de la hoja FBSSE 002
 Ya están dentro del grupo horas sociales y sus nombres empiezan con sse
 El menú lateral muestra la opción Registro diario cuando existe la ruta sse registro
*/

use Illuminate\Support\Facades\Route;
use Itca\HorasSociales\Http\Controllers\RegistroController;

Route::get('registro', [RegistroController::class, 'index'])->middleware('sse.estudiante')->name('registro');
Route::post('registro', [RegistroController::class, 'guardar'])->name('registro.guardar');
Route::delete('registro/{registro}', [RegistroController::class, 'borrar'])->name('registro.borrar');
Route::get('registro/{registro}/fotos/{evidencia}', [RegistroController::class, 'foto'])->name('registro.foto');
