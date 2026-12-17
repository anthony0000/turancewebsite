<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PublicMcpController extends Controller
{
    private const VERSION = '1.0.0';

    private const PROTOCOL_VERSION = '2025-06-18';

    public function card(): JsonResponse
    {
        return response()->json([
            '$schema' => 'https://static.modelcontextprotocol.io/schemas/mcp-server-card/v1.json',
            'version' => '1.0',
            'protocolVersion' => self::PROTOCOL_VERSION,
            'serverInfo' => $this->serverInfo(),
            'description' => 'Read-only information about Turance Technologies and its public pages.',
            'transport' => [
                'type' => 'streamable-http',
                'endpoint' => rtrim(config('seo.site_url'), '/').'/mcp',
            ],
            'capabilities' => [
                'tools' => new \stdClass,
                'resources' => new \stdClass,
            ],
            'authentication' => ['required' => false, 'schemes' => []],
            'tools' => ['get_company_overview'],
            'resources' => [
                rtrim(config('seo.site_url'), '/').'/home.md',
                rtrim(config('seo.site_url'), '/').'/llms.txt',
            ],
        ])->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Methods', 'GET')
            ->header('Access-Control-Allow-Headers', 'Content-Type')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    public function handle(Request $request): JsonResponse|Response
    {
        $origin = $request->header('Origin');
        if ($origin && rtrim($origin, '/') !== rtrim(config('seo.site_url'), '/')) {
            return response()->json(['error' => 'Origin is not allowed.'], 403);
        }

        $message = $request->json()->all();
        if (($message['jsonrpc'] ?? null) !== '2.0' || ! is_string($message['method'] ?? null)) {
            return $this->error($message['id'] ?? null, -32600, 'Invalid JSON-RPC request.');
        }

        if (! array_key_exists('id', $message)) {
            return response('', 202);
        }

        $id = $message['id'];
        $params = is_array($message['params'] ?? null) ? $message['params'] : [];
        $siteUrl = rtrim(config('seo.site_url'), '/');

        $result = match ($message['method']) {
            'initialize' => [
                'protocolVersion' => self::PROTOCOL_VERSION,
                'capabilities' => ['tools' => new \stdClass, 'resources' => new \stdClass],
                'serverInfo' => $this->serverInfo(),
                'instructions' => 'Read-only public information. Use get_company_overview or read the Markdown resources.',
            ],
            'ping' => new \stdClass,
            'tools/list' => ['tools' => [[
                'name' => 'get_company_overview',
                'description' => 'Get an overview of Turance Technologies, its services, location and contact links.',
                'inputSchema' => ['type' => 'object', 'properties' => new \stdClass, 'additionalProperties' => false],
                'annotations' => ['readOnlyHint' => true],
            ]]],
            'tools/call' => ($params['name'] ?? null) === 'get_company_overview'
                ? ['content' => [['type' => 'text', 'text' => view('seo.home-markdown')->render()]]]
                : null,
            'resources/list' => ['resources' => [
                ['uri' => $siteUrl.'/home.md', 'name' => 'Turance homepage', 'mimeType' => 'text/markdown'],
                ['uri' => $siteUrl.'/llms.txt', 'name' => 'Turance agent index', 'mimeType' => 'text/plain'],
            ]],
            'resources/read' => match ($params['uri'] ?? null) {
                $siteUrl.'/home.md' => ['contents' => [['uri' => $siteUrl.'/home.md', 'mimeType' => 'text/markdown', 'text' => view('seo.home-markdown')->render()]]],
                $siteUrl.'/llms.txt' => ['contents' => [['uri' => $siteUrl.'/llms.txt', 'mimeType' => 'text/plain', 'text' => view('seo.llms')->render()]]],
                default => null,
            },
            default => null,
        };

        if ($result === null) {
            return $this->error($id, -32601, 'Method or item not found.');
        }

        return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'result' => $result]);
    }

    private function serverInfo(): array
    {
        return ['name' => 'turance-technologies', 'title' => 'Turance Technologies', 'version' => self::VERSION];
    }

    private function error(mixed $id, int $code, string $message): JsonResponse
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => $id,
            'error' => ['code' => $code, 'message' => $message],
        ]);
    }
}
