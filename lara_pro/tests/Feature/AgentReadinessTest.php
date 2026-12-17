<?php

it('serves the homepage as Markdown when requested and advertises agent resources', function () {
    $html = $this->get('/')->assertOk()
        ->assertHeader('Vary', 'Accept')
        ->assertSee('webmcp.js', false)
        ->assertSee('type="text/markdown"', false);

    expect($html->headers->get('Link'))->toContain('/llms.txt', '/home.md');

    $this->withHeaders(['Accept' => 'text/markdown'])->get('/')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8')
        ->assertSee('# Turance Technologies', false)
        ->assertSee('## Services', false)
        ->assertDontSee('<html', false);

    $this->get('/home.md')->assertOk()->assertHeader('Content-Type', 'text/markdown; charset=UTF-8');
});

it('publishes an Organization and links the about, contact and legal pages', function () {
    config()->set('seo.same_as', ['https://www.linkedin.com/company/example-company']);
    $response = $this->get('/')->assertOk();
    $response->assertSee('"@type": "Organization"', false)
        ->assertSee('"sameAs":', false)
        ->assertSee('https://www.linkedin.com/company/example-company', false)
        ->assertSee('href="'.route('about.show').'"', false)
        ->assertSee('href="'.route('contact.show').'"', false)
        ->assertSee('href="'.route('privacy.show').'"', false)
        ->assertSee('href="'.route('terms.show').'"', false);

    $this->get('/about')->assertOk()->assertSee('Everything', false);
    $this->get('/robots.txt')->assertOk()->assertSee('Content-Signal: search=yes, ai-train=no', false);
});

it('publishes a working read-only MCP server and card', function () {
    $card = $this->get('/.well-known/mcp/server-card.json')->assertOk()
        ->assertHeader('Access-Control-Allow-Origin', '*')
        ->assertJsonPath('serverInfo.name', 'turance-technologies')
        ->assertJsonPath('transport.type', 'streamable-http')
        ->assertJsonPath('transport.endpoint', 'https://turancetechnologies.com/mcp');

    expect($card->json('capabilities'))->toHaveKeys(['tools', 'resources']);

    $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => ['protocolVersion' => '2025-06-18']])
        ->assertOk()->assertJsonPath('result.serverInfo.name', 'turance-technologies');
    $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list'])
        ->assertOk()->assertJsonPath('result.tools.0.name', 'get_company_overview');
    $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 3, 'method' => 'tools/call', 'params' => ['name' => 'get_company_overview', 'arguments' => []]])
        ->assertOk()->assertJsonPath('result.content.0.type', 'text')->assertSee('# Turance Technologies', false);
    $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 4, 'method' => 'resources/read', 'params' => ['uri' => 'https://turancetechnologies.com/home.md']])
        ->assertOk()->assertJsonPath('result.contents.0.mimeType', 'text/markdown');
});
