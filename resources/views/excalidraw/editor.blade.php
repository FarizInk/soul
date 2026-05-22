@extends('excalidraw.layout')

@section('content')
<div id="excalidraw-editor"
     data-drawing="{{ isset($drawing) ? json_encode($drawing) : 'null' }}"
     data-drawing-id="{{ isset($drawing) ? $drawing->id : '' }}">
</div>
@endsection
