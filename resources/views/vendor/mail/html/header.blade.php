{{--
    The picture at the top of every email. Email apps can't show our web fonts or an SVG logo,
    so the logo and the name are part of the picture. If pictures are blocked, the "alt" text shows the name.
--}}
@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}"><img src="{{ asset('images/email-banner.jpg') }}" class="banner" width="570" alt="{{ config('app.name') }}"></a>
</td>
</tr>
