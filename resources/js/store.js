import { setUpAreas } from './lib/areas';
import { setUpConfirms, setUpDialogs } from './lib/dialogs';
import { setUpPasswordButtons } from './lib/passwords';
import { setUpAgentTools } from './store/agent-tools';
import { setUpCart } from './store/cart';
import { setUpCheckout } from './store/checkout';
import { setUpFilters } from './store/filters';
import { setUpLoadMore } from './store/load-more';
import { setUpPixel } from './store/pixel';
import { setUpProduct } from './store/product';
import { setUpSliders } from './store/slider';

setUpDialogs();
setUpConfirms();
setUpAreas();
setUpPasswordButtons();
setUpCart();
setUpProduct();
setUpCheckout();
setUpSliders();
setUpFilters();
setUpLoadMore();
setUpPixel();
setUpAgentTools();

// The order is placed and the customer chose to pay online, so go on to the payment page.
const payNow = document.querySelector('[data-pay-now]');
if (payNow) window.location.assign(payNow.href);

document.querySelectorAll('[data-auto-submit]').forEach((field) => field.addEventListener('change', () => field.form.requestSubmit()));
document.querySelector('[data-print]')?.addEventListener('click', () => window.print());
