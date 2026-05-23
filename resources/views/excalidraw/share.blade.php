@extends('excalidraw.layout')

@section('content')
<div id="excalidraw-share"
     data-drawing="{{ json_encode($drawing) }}">
</div>
@endsection
