@extends('errors::minimal')

@section('title', 'Error del servidor')
@section('code', (string) $exception->getStatusCode())
@section('message', 'Ocurrió un problema en el servidor. Inténtalo nuevamente en unos minutos.')
