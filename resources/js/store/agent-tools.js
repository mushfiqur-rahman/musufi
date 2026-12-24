import { addToCart } from './cart';

/**
 * Offers the shop's tools to an AI assistant inside the browser (WebMCP). Other
 * browsers have no such thing, and then nothing happens here. The reading tools
 * are the ones of /mcp, so they are written once: see app/Mcp/ShopServer.php.
 */
export function setUpAgentTools() {
    // The draft moved this twice: https://webmachinelearning.github.io/webmcp/
    const browser = [window.toolManager, document.modelContext, navigator.modelContext].find((place) => typeof place?.registerTool === 'function');
    const { agentTools, agentUrl } = document.body.dataset;
    if (!browser || !agentTools) return;

    const tools = JSON.parse(agentTools).map((tool) => ({ ...tool, execute: (input) => ask(agentUrl, tool.name, input) }));
    for (const tool of [...tools, cartTool]) {
        // A draft can refuse a tool. That must never stop the rest of the page.
        Promise.resolve()
            .then(() => browser.registerTool({ outputSchema: { type: 'object' }, ...tool }))
            .catch((error) => console.warn(`The tool ${tool.name} is not available.`, error));
    }
}

/** Fills the cart that the customer sees. Ordering stays with the customer, so there is no tool for it. */
const cartTool = {
    name: 'add_to_cart',
    title: 'Add to cart',
    description: "Puts one size of a product in the customer's cart and shows the cart. It does not place an order: the customer does that at checkout.",
    inputSchema: {
        type: 'object',
        properties: {
            size_id: { type: 'integer', description: 'The size_id from search_products or get_product.' },
            quantity: { type: 'integer', minimum: 1, maximum: 20, description: 'How many. 1 when left out.' },
        },
        required: ['size_id'],
    },
    annotations: { readOnlyHint: false },
    execute: async ({ size_id, quantity = 1 }) => {
        const { ok, body } = await addToCart({ variant_id: size_id, qty: quantity });

        return answer({ added: ok, message: body.message || 'This size does not exist.', items_in_cart: body.count, subtotal: body.subtotal }, !ok);
    },
};

async function ask(url, name, input) {
    const response = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json, text/event-stream' },
        body: JSON.stringify({ jsonrpc: '2.0', id: 1, method: 'tools/call', params: { name, arguments: input ?? {} } }),
    });
    const { result, error } = await response.json().catch(() => ({}));

    return result ?? answer({ message: error?.message ?? 'The shop did not answer. Try again in a minute.' }, true);
}

const answer = (data, isError = false) => ({ content: [{ type: 'text', text: JSON.stringify(data) }], structuredContent: data, isError });
