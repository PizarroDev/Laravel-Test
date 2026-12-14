@extends('errors::minimal')

@section('title', 'Error en la solicitud')
@section('code', (string) $exception->getStatusCode())
@section('message', 'No pudimos procesar tu solicitud.')
