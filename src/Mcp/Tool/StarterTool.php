<?php

namespace App\Mcp\Tool;

use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Schema\ToolAnnotations;

final class StarterTool
{
    /** Vérifie que le serveur MCP répond, sans interroger le catalogue. */
    #[McpTool(
        name: 'ping',
        annotations: new ToolAnnotations(
            readOnlyHint: true,
            destructiveHint: false,
            openWorldHint: false,
        ),
    )]
    #[Schema(additionalProperties: false)]
    public function ping(): array
    {
        return ['status' => 'ok'];
    }
}
