<?php

it('returns a successful response', function () {
    $response = $this->get('/');

    $response
        ->assertStatus(200)
        ->assertSee('aria-label="Digital products, built to lead."', false)
        ->assertSee('Excellence, delivered.')
        ->assertSee('Trusted by teams at')
        ->assertSee('Start your project')
        ->assertSee('data-silk', false)
        ->assertDontSee('Web Authority Sharper')
        ->assertDontSee('home-luxury');
});

it('shows attributed client testimonials on the home page', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('id="testimonials"', false)
        ->assertSee('In their words')
        ->assertSee('Oluwafemi Oluwole')
        ->assertSee('Oracode Limited')
        ->assertSee('Joy Ugoyah')
        ->assertSee('Stavmia Technologies')
        ->assertSee('Chirdan John')
        ->assertSee('Homafella Realty');

    $this->get('/testimonial.html')->assertRedirect('/#testimonials');
});
