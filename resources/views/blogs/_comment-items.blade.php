@foreach($comments as $comment)
    @include('blogs._comment-item', ['comment' => $comment, 'depth' => $depth])
@endforeach
