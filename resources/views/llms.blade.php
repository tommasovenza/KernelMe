# Tommaso Venza

> Personal site of Tommaso Venza, a web developer based in Italy working with Laravel, PHP and JavaScript. It hosts his portfolio, a blog (articles written in Italian), his music and a live page of what he is listening to.

## Pages

- [Home]({{ route('home') }}): who I am, what I work on, client and personal projects
- [Blog]({{ route('blog') }}): articles on developer life, career and side projects
- [Music]({{ route('music') }}): photos of my guitars and live gigs
- [Listens]({{ route('listens') }}): what I am listening to now, recent tracks, top artists and albums
- [Contacts]({{ route('contacts') }}): contact form
- [Privacy Policy]({{ route('privacy') }})

## Articles

@foreach ($posts as $post)
- [{!! strip_tags($post->title) !!}]({{ route('post.show', $post) }}): {!! \Illuminate\Support\Str::squish(strip_tags($post->excerpt)) !!}
@endforeach

## Profiles

- [GitHub](https://github.com/tommasovenza)
- [LinkedIn](https://www.linkedin.com/in/tommasovenza/)
