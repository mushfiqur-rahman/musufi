// MCP Server Card (SEP-1649 / SEP-2127): lets agents discover the /mcp server
// without connecting first. Served at /.well-known/mcp/server-card.json (one card)
// and /.well-known/mcp/server-cards.json (list form).
import { MCP_CAPABILITIES, MCP_INSTRUCTIONS, MCP_PATH, MCP_PROTOCOL_VERSIONS, MCP_SERVER_INFO, MCP_TOOLS, MCP_VERSION } from "./mcp";
import { site } from "./site";

export function serverCard() {
  const endpoint = `${site.url}${MCP_PATH}`;
  return {
    $schema: "https://static.modelcontextprotocol.io/schemas/mcp-server-card/v1.json",
    version: "1.0",
    name: MCP_SERVER_INFO.name,
    title: MCP_SERVER_INFO.title,
    description: `Read-only product, price and policy lookup for ${site.nameLatin}, a Bangladeshi online food shop.`,
    websiteUrl: site.url,
    documentationUrl: `${site.url}/llms.txt`,
    iconUrl: `${site.url}/favicon.ico`,
    protocolVersion: MCP_PROTOCOL_VERSIONS[0],
    supportedProtocolVersions: MCP_PROTOCOL_VERSIONS,
    serverInfo: { ...MCP_SERVER_INFO, version: MCP_VERSION },
    transport: { type: "streamable-http", endpoint },
    remotes: [{ type: "streamable-http", url: endpoint }],
    capabilities: MCP_CAPABILITIES,
    authentication: { required: false, schemes: [] },
    instructions: MCP_INSTRUCTIONS,
    tools: MCP_TOOLS,
    resources: [],
    prompts: [],
  };
}

export const CARD_HEADERS = {
  "content-type": "application/json; charset=utf-8",
  "access-control-allow-origin": "*",
  "access-control-allow-methods": "GET",
  "access-control-allow-headers": "Content-Type",
  "cache-control": "public, max-age=3600",
};
