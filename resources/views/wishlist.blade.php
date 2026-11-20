@extends('layouts.app')

@section('title', 'Ma wishlist')

@section('styles')
    @vite('resources/css/wishlist.css')
@endsection

@section('content')
        <section class="wish-wishlist">
          <header class="wish-wishlist__header">
            <h1>Ma wishlist</h1>
            <p>Les jeux que vous avez mis de cote pour plus tard.</p>
          </header>

          <div class="wish-wishlist__grid">
            @forelse ($games as $id => $game)
              <article
                class="card movie-card game-card"
                aria-label="Jeu {{ $game['title'] }}"
              >
                <figure class="game-card__cover">
                  <img
                    src="{{ $game['cover_url'] }}"
                    alt="Affiche de {{ $game['title'] }}"
                    width="300"
                    height="450"
                  />
                </figure>

                <div class="card-body game-card__body">
                  <div class="game-card__badges">
                    <span class="badge badge-secondary">{{ $game['category'] }}</span>
                    <span class="badge badge-success">Disponible</span>
                  </div>

                  <h3 class="card-title game-card__title">{{ $game['title'] }}</h3>
                  <p class="game-card__meta">
                    {{ $game['release_year'] }} - {{ implode(', ', $game['platforms']) }}
                  </p>

                  <div class="game-card__rating" aria-label="Note moyenne">
                    <span class="game-card__rating-value">{{ $game['rating'] }}</span>
                    <span class="game-card__rating-max">/5</span>
                  </div>

                  <p class="game-card__synopsis">{{ $game['synopsis'] }}</p>

                  <div class="card-actions game-card__actions">
                    <a class="btn btn-sm btn-ghost" href="{{ route('games.show', $id) }}">
                      Details
                    </a>
                    <button class="btn btn-sm btn-secondary">Retirer</button>
                  </div>
                </div>
              </article>
            @empty
              <p>Votre wishlist est vide.</p>
            @endforelse
          </div>
        </section>
      
@endsection
