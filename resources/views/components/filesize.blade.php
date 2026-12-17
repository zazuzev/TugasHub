@props(['bytes'])
@php($size = (int) $bytes){{ $size >= 1048576 ? number_format($size / 1048576, 1).' MB' : number_format(ceil($size / 1024)).' KB' }}
