@extends('layouts.focus')

@section('title', 'Notifikasi - Vonic')
@section('page_title', 'Notifikasi')

@section('content')
  <x-notifikasi-page :backUrl="route('home')" />
@endsection
