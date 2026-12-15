@props(['name'])
<span class="icon" aria-hidden="true">{{ [
    'home'=>'⌂','file'=>'▤','camp'=>'⌂','family'=>'♧','box'=>'◇','truck'=>'▱','reports'=>'▥','chat'=>'◫',
    'users'=>'◎','audit'=>'◷','check'=>'✓','arrow'=>'←','out'=>'↗','bell'=>'◌','menu'=>'☰','search'=>'⌕',
][$name] ?? '•' }}</span>
