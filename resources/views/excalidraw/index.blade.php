@extends('excalidraw.layout')

@section('content')
<div id="excalidraw-list" data-drawings="{{ json_encode($drawings) }}"></div>
@endsection
