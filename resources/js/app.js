import './bootstrap';

const checkout = document.querySelector('[data-demo-checkout]');
const paymentDialog = document.querySelector('[data-payment-dialog]');

if (checkout && paymentDialog) {
    const pay = paymentDialog.querySelector('[data-payment-pay]');
    const cancel = paymentDialog.querySelector('[data-payment-cancel]');
    const spinner = paymentDialog.querySelector('[data-payment-spinner]');
    const message = paymentDialog.querySelector('[data-payment-message]');
    const next = paymentDialog.querySelector('[data-payment-continue]');
    const submit = checkout.querySelector('button[type="submit"]');
    const checkoutDialog = document.querySelector('[data-checkout-dialog]');
    const checkoutOpeners = [...document.querySelectorAll('[data-checkout-open]')];
    const successDialog = document.querySelector('[data-payment-success-dialog]');
    const successContent = successDialog?.querySelector('[data-payment-success-content]');
    let processing = false;
    let completed = false;
    let reviewData;

    checkoutOpeners.forEach((button) => button.addEventListener('click', () => {
        if (processing) return;
        const dialog = completed && successContent?.childElementCount ? successDialog : checkoutDialog;
        if (dialog && !dialog.open) dialog.showModal();
    }));
    checkout.querySelector('[data-checkout-cancel]')?.addEventListener('click', () => checkoutDialog?.close());
    if (checkoutDialog?.hasAttribute('data-auto-open')) checkoutDialog.showModal();


    const syncPricing = () => {
        const formData = new FormData(checkout);
        const method = formData.get('payment_method');
        const requested = Number(formData.get('quantity') ?? 1);
        const quantity = Number.isInteger(requested) && requested >= 1 && requested <= 999 ? requested : 1;
        const subtotal = BigInt(checkout.dataset.unitCents) * BigInt(quantity);
        const tax = (subtotal * BigInt(checkout.dataset.gstBasis) + 5000n) / 10000n;
        const delivery = BigInt(checkout.dataset.deliveryCents);
        const totalFor = (type) => subtotal + tax + (type === 'cod' ? delivery : 0n);
        const decimal = (cents) => (Number(cents) / 100).toFixed(2);
        const money = (cents) => `₹${(Number(cents) / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        const total = totalFor(method);
        checkout.querySelector('[name="quoted_total"]').value = decimal(total);
        pay.dataset.total = money(total).slice(1);
        document.querySelectorAll('[data-checkout-pricing]').forEach((panel) => {
            const type = panel.dataset.checkoutPricing;
            panel.hidden = type !== method;
            const values = { quantity: String(quantity), subtotal: money(subtotal), gst_amount: money(tax), amount: money(totalFor(type)) };
            panel.querySelectorAll('[data-price-field]').forEach((field) => {
                field.textContent = values[field.dataset.priceField];
            });
        });
        paymentDialog.querySelector('[data-confirm-quantity]').textContent = String(quantity);
        checkout.querySelectorAll('[data-cod-total]').forEach((amount) => { amount.textContent = money(totalFor('cod')).slice(1); });
    };
    checkout.addEventListener('change', syncPricing);
    checkout.addEventListener('input', syncPricing);
    syncPricing();

    checkout.addEventListener('submit', (event) => {
        if (processing || completed) {
            event.preventDefault();
            if (completed && successContent?.childElementCount && !successDialog.open) successDialog.showModal();
            return;
        }
        event.preventDefault();
        if (!checkout.reportValidity()) return;
        syncPricing();
        reviewData = new FormData(checkout);
        const cod = reviewData.get('payment_method') === 'cod';
        paymentDialog.querySelector('[data-confirm-method]').textContent = cod ? 'Cash on delivery (COD)' : 'Prepaid — demo payment';
        for (const field of ['name', 'phone', 'address']) {
            const detail = paymentDialog.querySelector(`[data-confirm-${field}]`);
            if (detail) detail.textContent = reviewData.get(`shipping_${field}`) ?? '';
        }
        paymentDialog.querySelector('[data-payment-notice]').textContent = cod
            ? `Pay ₹${pay.dataset.total} on delivery. No payment is collected now.`
            : 'This is a demo payment. No real money is charged.';
        pay.textContent = cod ? 'Confirm COD order' : `Confirm & pay ₹${pay.dataset.total} (demo)`;
        message.textContent = 'Check your details before confirming.';
        pay.hidden = false;
        cancel.textContent = 'Edit details';
        next.hidden = true;
        checkoutDialog?.close();
        paymentDialog.showModal();
    });

    const editDetails = () => {
        if (processing || completed) return;
        paymentDialog.close();
        if (checkoutDialog && !checkoutDialog.open) checkoutDialog.showModal();
    };
    cancel.addEventListener('click', editDetails);
    paymentDialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        editDetails();
    });

    pay.addEventListener('click', async () => {
        if (processing || completed || !reviewData) return;
        processing = true;
        pay.disabled = true;
        cancel.disabled = true;
        submit.disabled = true;
        spinner.hidden = false;
        const cod = reviewData.get('payment_method') === 'cod';
        message.textContent = cod ? 'Placing your COD order…' : 'Processing your demo payment…';
        paymentDialog.setAttribute('aria-busy', 'true');
        const data = reviewData;
        if (!cod) data.set('demo_payment_confirmed', '1');

        try {
            if (!cod) await new Promise((resolve) => setTimeout(resolve, 3000));
            const response = await fetch(checkout.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: data,
                credentials: 'same-origin',
            });
            const result = await response.json();
            if (!response.ok) {
                const errors = Object.values(result.errors ?? {}).flat();
                throw new Error(errors.join(' ') || result.message || 'Unable to place your order.');
            }
            completed = true;
            if (!cod) {
                paymentDialog.close();
                if (successDialog && successContent && result.success_html) {
                    successContent.innerHTML = result.success_html;
                    submit.textContent = 'View payment receipt';
                    checkoutOpeners.forEach((button) => { button.textContent = 'View payment receipt'; });
                    successDialog.showModal();
                } else {
                    window.location.assign(result.redirect);
                }
                return;
            }
            message.textContent = result.message;
            pay.hidden = true;
            cancel.hidden = true;
            next.href = result.redirect;
            next.hidden = false;
            next.focus();
        } catch (error) {
            message.textContent = error instanceof SyntaxError || error instanceof TypeError
                ? 'Unable to confirm your order. Check My Library before trying again.'
                : error.message;
            pay.hidden = true;
            cancel.textContent = 'Edit details';
        } finally {
            processing = false;
            spinner.hidden = true;
            pay.disabled = false;
            cancel.disabled = false;
            submit.disabled = completed && cod;
            paymentDialog.removeAttribute('aria-busy');
        }
    });
}

// Native dialogs keep focus inside the selected order and support Escape to close.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-library-details]');
    if (!button) return;
    const dialog = document.getElementById(button.dataset.libraryDetails);
    if (dialog && !dialog.open) dialog.showModal();
});

document.querySelectorAll('[data-library-dialog]').forEach((dialog) => {
    dialog.addEventListener('cancel', (event) => {
        if (dialog.dataset.submitting === 'true') event.preventDefault();
    });
    dialog.addEventListener('click', (event) => {
        if (event.target !== dialog || dialog.dataset.submitting === 'true') return;
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right ||
            event.clientY < bounds.top || event.clientY > bounds.bottom) {
            dialog.close();
        }
    });
});

// Keep the open buyer dialog mounted while replacing its order with server-rendered state.
document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!form.matches('[data-buyer-cancellation]')) return;
    event.preventDefault();
    const dialog = form.closest('[data-library-dialog]');
    if (!dialog || dialog.dataset.submitting === 'true' || !form.reportValidity()) return;
    dialog.dataset.submitting = 'true';
    dialog.setAttribute('aria-busy', 'true');
    const buttons = [...dialog.querySelectorAll('button')];
    const feedback = dialog.querySelector('[data-library-feedback]');
    buttons.forEach((button) => { button.disabled = true; });
    feedback.hidden = false;
    feedback.textContent = 'Sending your request…';
    try {
        const response = await fetch(form.action, {
            method: 'POST', headers: { Accept: 'application/json' },
            credentials: 'same-origin', cache: 'no-store', body: new FormData(form),
        });
        const result = await response.json();
        if (!response.ok && !result.item_html) throw new Error(Object.values(result.errors ?? {}).flat().join(' ') || result.message || 'Unable to send this request.');
        const page = new DOMParser().parseFromString(result.item_html, 'text/html');
        const updatedDialog = page.getElementById(dialog.id);
        const selector = `[data-library-order-row="${dialog.dataset.orderId}"]`;
        const updatedRow = page.querySelector(selector);
        const row = document.querySelector(selector);
        if (!updatedDialog || !updatedRow || !row) throw new Error('Your request was sent, but its display could not update. Please reload to check the latest status.');
        row.replaceWith(document.importNode(updatedRow, true));
        dialog.innerHTML = updatedDialog.innerHTML;
        const success = dialog.querySelector('[data-library-feedback]');
        success.hidden = false;
        success.textContent = result.message;
        dialog.scrollTop = 0;
        success.focus();
    } catch (error) {
        feedback.textContent = error instanceof SyntaxError || error instanceof TypeError
            ? 'Unable to confirm the request. Check its status before trying again.' : error.message;
        feedback.focus();
    } finally {
        delete dialog.dataset.submitting;
        dialog.removeAttribute('aria-busy');
        buttons.forEach((button) => { button.disabled = false; });
    }
});

document.querySelectorAll('[data-library-dialog][data-reopen]').forEach((dialog) => {
    if (!dialog.open) dialog.showModal();
});

// Open the purchased order when arriving from its storefront book page.
const linkedOrderId = window.location.hash.slice(1);
if (linkedOrderId.startsWith('library-order-')) {
    const linkedOrder = document.getElementById(linkedOrderId);
    if (linkedOrder?.matches('[data-library-dialog]') && !linkedOrder.open) {
        linkedOrder.showModal();
    }
}

// Explain the selected decision and validate the required response before sending.
function updateCancellationReview(form) {
    const rejected = form.elements.decision.value === 'rejected';
    form.elements.response.required = rejected;
    const preview = form.querySelector('[data-decision-preview]');
    const approved = form.elements.decision.value === 'approved';
    if (form.elements.shipment_resolved) form.elements.shipment_resolved.required = approved;
    preview.textContent = rejected
        ? 'The order stays active and delivery can resume. Tell the buyer why you are rejecting the request.'
        : approved
            ? (preview.dataset.paid === '1'
                ? `Cancel this order and mark ₹${preview.dataset.amount} refunded (demo).`
                : 'Cancel this order. No payment was collected and no refund is needed.')
            : 'Choose a decision to see what happens next.';
}
document.querySelectorAll('[data-cancellation-review]').forEach(updateCancellationReview);
document.addEventListener('change', (event) => {
    const form = event.target.closest('[data-cancellation-review]');
    if (form) updateCancellationReview(form);
});

// Refresh only seller content so open dialogs, filters and sidebar stay in place.
async function refreshSellerRegion() {
    const region = document.querySelector('[data-seller-live-region]');
    if (!region) return true;
    region.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(window.location.href, {
            headers: { Accept: 'text/html' }, credentials: 'same-origin', cache: 'no-store',
        });
        if (!response.ok || response.redirected) return false;
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const updated = page.querySelector('[data-seller-live-region]');
        if (!updated) return false;
        const replacement = document.importNode(updated, true);
        region.replaceWith(replacement);
        replacement.querySelectorAll('[data-cancellation-review]').forEach(updateCancellationReview);
        return true;
    } catch {
        return false;
    } finally {
        region.removeAttribute('aria-busy');
    }
}

let sellerInlineSaving = false;
document.addEventListener('submit', async (event) => {
    const form = event.target;
    const region = form.closest('[data-seller-live-region]');
    if (!region || form.method.toUpperCase() !== 'POST') return;
    event.preventDefault();
    if (sellerInlineSaving || !form.reportValidity()) return;
    sellerInlineSaving = true;
    let feedback = form.querySelector('[data-seller-form-feedback]');
    if (!feedback) {
        feedback = document.createElement('p');
        feedback.dataset.sellerFormFeedback = '';
        feedback.className = 'mb-4 rounded-xl border border-teal-200 bg-teal-50 p-4 text-sm text-teal-900';
        feedback.setAttribute('role', 'status');
        form.prepend(feedback);
    }
    feedback.setAttribute('role', 'status');
    feedback.textContent = 'Saving update…';
    const buttons = [...form.querySelectorAll('button')];
    buttons.forEach((button) => { button.disabled = true; });
    try {
        const response = await fetch(form.action, {
            method: 'POST', headers: { Accept: 'application/json' },
            credentials: 'same-origin', body: new FormData(form),
        });
        const result = await response.json();
        if (!response.ok) throw new Error(Object.values(result.errors ?? {}).flat().join(' ') || result.message || 'Unable to save this update.');
        // Keep the outcome visible after the submitted form is replaced.
        document.querySelector('[data-seller-live-feedback]')?.remove();
        feedback.dataset.sellerLiveFeedback = '';
        delete feedback.dataset.sellerFormFeedback;
        region.before(feedback);
        const refreshed = await refreshSellerRegion();
        feedback.textContent = refreshed ? result.message : `${result.message} The update was saved, but the list could not refresh. Please reload to check its latest status.`;
    } catch (error) {
        feedback.setAttribute('role', 'alert');
        feedback.scrollIntoView({ block: 'nearest' });
        feedback.textContent = error instanceof TypeError || error instanceof SyntaxError
            ? 'Unable to confirm the update. Please reload to check its latest status.' : error.message;
    } finally {
        sellerInlineSaving = false;
        buttons.forEach((button) => { button.disabled = false; });
    }
});

const sellerBookDialog = document.querySelector('[data-seller-book-dialog]');
if (sellerBookDialog) {
    const content = sellerBookDialog.querySelector('[data-seller-dialog-content]');
    const message = sellerBookDialog.querySelector('[data-seller-dialog-message]');
    const retry = sellerBookDialog.querySelector('[data-seller-dialog-retry]');
    const close = sellerBookDialog.querySelector('[data-seller-dialog-close]');
    let currentUrl;
    let requestController;
    let saving = false;

    const loadDetails = async (url, successMessage = '', openOrders = []) => {
        requestController?.abort();
        const controller = new AbortController();
        requestController = controller;
        currentUrl = url;
        content.replaceChildren();
        message.hidden = false;
        message.textContent = 'Loading details…';
        retry.hidden = true;
        content.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                credentials: 'same-origin', signal: controller.signal, cache: 'no-store',
            });
            if (!response.ok || response.redirected) throw new Error('Unable to load book details. Please try again or refresh the catalogue.');
            const html = await response.text();
            if (controller.signal.aborted) return;
            content.innerHTML = html;
            const summary = content.querySelector('[data-seller-book-summary]');
            if (summary) {
                const row = document.querySelector(`[data-catalogue-book="${summary.dataset.bookId}"]`);
                for (const field of ['sold', 'collected', 'paid']) {
                    const value = row?.querySelector(`[data-catalogue-${field}]`);
                    if (value) value.textContent = summary.dataset[field];
                }
            }
            content.querySelectorAll('[data-order-id]').forEach((order) => {
                order.open = openOrders.includes(order.dataset.orderId);
            });
            message.textContent = successMessage;
            message.hidden = !successMessage;
        } catch (error) {
            if (error.name === 'AbortError') return;
            message.textContent = successMessage ? `${successMessage} Refresh the details to see the latest totals.` : 'Unable to load book details. Please try again or refresh the catalogue.';
            retry.hidden = false;
        } finally {
            if (requestController === controller) content.removeAttribute('aria-busy');
        }
    };

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-seller-book-url]');
        if (!button || saving) return;
        if (!sellerBookDialog.open) sellerBookDialog.showModal();
        loadDetails(button.dataset.sellerBookUrl);
    });
    retry.addEventListener('click', () => loadDetails(currentUrl));
    sellerBookDialog.addEventListener('cancel', (event) => {
        if (saving) event.preventDefault();
    });
    sellerBookDialog.addEventListener('close', () => requestController?.abort());
    content.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (saving) { event.preventDefault(); return; }
        if (!link || !currentUrl || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        if (new URL(link.href).pathname === new URL(currentUrl, window.location.href).pathname) {
            event.preventDefault();
            loadDetails(link.href);
        }
    });
    content.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (saving) return;
        const form = event.target;
        if (!form.reportValidity()) return;
        saving = true;
        close.disabled = true;
        const buttons = [...form.querySelectorAll('button')];
        buttons.forEach((button) => { button.disabled = true; });
        const openOrders = [...content.querySelectorAll('[data-order-id][open]')].map((order) => order.dataset.orderId);
        message.hidden = false;
        message.textContent = 'Saving update…';
        try {
            const data = new FormData(form);
            const ordersRegion = document.querySelector('[data-seller-orders-region]');
            if (ordersRegion) {
                const params = new URL(window.location.href).searchParams;
                data.set('orders_context', '1');
                data.set('orders_search', params.get('q') ?? '');
                data.set('orders_delivery', params.get('delivery') ?? '');
                data.set('orders_request', params.get('request') ?? '');
                data.set('orders_page', ordersRegion.querySelector('[data-orders-page]')?.dataset.ordersPage ?? params.get('page') ?? '1');
            }
            const response = await fetch(form.action, {
                method: 'POST', headers: { Accept: 'application/json' },
                credentials: 'same-origin', cache: 'no-store', body: data,
            });
            const result = await response.json();
            if (!response.ok) throw new Error(Object.values(result.errors ?? {}).flat().join(' ') || result.message || 'Unable to save this update.');
            if (ordersRegion && result.order_html && result.orders_html) {
                const page = new DOMParser().parseFromString(result.orders_html, 'text/html');
                const updated = page.querySelector('[data-seller-orders-region]');
                if (!updated) throw new Error('The update was saved but its display could not update. Please check the latest status.');
                ordersRegion.replaceWith(document.importNode(updated, true));
                content.innerHTML = result.order_html;
                message.hidden = false;
                message.textContent = result.message;
                retry.hidden = true;
            } else {
                await loadDetails(currentUrl, result.message, openOrders);
                const refreshed = await refreshSellerRegion();
                if (!refreshed) {
                    message.hidden = false;
                    message.textContent = `${result.message} The update was saved, but the list could not refresh. Please reload to check its latest status.`;
                }
            }
        } catch (error) {
            message.textContent = error instanceof SyntaxError || error instanceof TypeError
                ? 'Unable to confirm the update. Refresh the details to check the latest status.' : error.message;
        } finally {
            saving = false;
            close.disabled = false;
            buttons.forEach((button) => { button.disabled = false; });
        }
    });
}

// The same book fields serve the catalogue dialog and the edit form.
document.querySelectorAll('[data-book-form]').forEach((form) => {
    const format = form.querySelector('[name="format"]');
    const pdfFields = form.querySelector('#pdf-fields');
    const physicalFields = form.querySelector('#physical-fields');
    const file = form.querySelector('[name="pdf"]');
    const stock = form.querySelector('[name="stock"]');
    const delivery = form.querySelector('[name="shipping_fee"]');
    const sync = () => {
        const physical = format.value === 'physical';
        pdfFields.classList.toggle('hidden', physical);
        physicalFields.classList.toggle('hidden', !physical);
        file.required = !physical && form.dataset.existing !== 'true';
        stock.required = physical;
        delivery.required = physical;
    };
    format.addEventListener('change', sync);
    sync();
});

const addBookDialog = document.querySelector('[data-add-book-dialog]');
if (addBookDialog) {
    let submitting = false;
    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-add-book-open]') && !addBookDialog.open) addBookDialog.showModal();
    });
    addBookDialog.querySelector('[data-add-book-cancel]').addEventListener('click', () => addBookDialog.close());
    addBookDialog.addEventListener('cancel', (event) => {
        if (submitting) event.preventDefault();
    });
    addBookDialog.querySelector('[data-book-form]').addEventListener('submit', (event) => {
        if (submitting) { event.preventDefault(); return; }
        submitting = true;
        addBookDialog.setAttribute('aria-busy', 'true');
        addBookDialog.querySelectorAll('button').forEach((button) => { button.disabled = true; });
        event.target.querySelector('button[type="submit"]').textContent = 'Submitting book…';
    });
    if (addBookDialog.hasAttribute('data-auto-open')) addBookDialog.showModal();
}

const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
const sidebarPanel = document.querySelector('[data-sidebar-panel]');
if (sidebarToggle && sidebarPanel) {
    const desktop = window.matchMedia('(min-width: 1024px)');
    const setMenu = (expanded) => {
        sidebarPanel.hidden = !expanded;
        sidebarToggle.setAttribute('aria-expanded', String(expanded));
    };
    setMenu(desktop.matches);
    sidebarToggle.addEventListener('click', () => setMenu(sidebarPanel.hidden));
    desktop.addEventListener('change', (event) => setMenu(event.matches));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !desktop.matches && !sidebarPanel.hidden && !document.querySelector('dialog[open]')) {
            setMenu(false);
            sidebarToggle.focus();
        }
    });
}

// Keep the designed cover visible when an uploaded image is missing or unreadable.
document.querySelectorAll('[data-book-cover-image]').forEach((cover) => {
    const showFallback = () => {
        const fallback = cover.parentElement.querySelector('[data-book-cover-fallback]');
        if (!fallback) return;
        cover.hidden = true;
        cover.parentElement.classList.remove('book-cover-sleeve--image');
        fallback.hidden = false;
    };
    cover.addEventListener('error', showFallback);
    if (cover.complete && cover.naturalWidth === 0) showFallback();
});

document.querySelectorAll('[data-book-open-scene]').forEach((scene) => {
    const trigger = scene.querySelector('[data-book-open-trigger]');
    const summary = scene.querySelector('.book-open-summary');
    const content = scene.querySelector('[data-summary-content]');
    const navigation = scene.querySelector('[data-summary-navigation]');
    const pageCount = scene.querySelector('[data-summary-page-count]');
    const previous = scene.querySelector('[data-summary-previous]');
    const next = scene.querySelector('[data-summary-next]');
    const hint = scene.querySelector('[data-book-open-hint]');
    if (!trigger) return;

    if (content && navigation && pageCount && previous && next) {
        const pageCharacterLimit = window.matchMedia('(max-width: 639px)').matches ? 150 : 320;
        const words = content.textContent.trim().split(/\s+/).filter(Boolean);
        const pages = [];
        let page = '';
        for (const word of words) {
            if (page && `${page} ${word}`.length > pageCharacterLimit) {
                pages.push(page);
                page = word;
            } else {
                page = page ? `${page} ${word}` : word;
            }
        }
        if (page) pages.push(page);
        let currentPage = 0;
        const showPage = (index, direction = '') => {
            const oldText = content.textContent;
            currentPage = Math.max(0, Math.min(index, pages.length - 1));
            if (direction !== 'previous') content.textContent = pages[currentPage] || '';
            pageCount.textContent = `${currentPage + 1} / ${pages.length}`;
            previous.disabled = currentPage === 0;
            next.disabled = currentPage === pages.length - 1;
            if (direction && summary && oldText !== (pages[currentPage] || '')) {
                const turningPage = summary.cloneNode(true);
                turningPage.className = `summary-page-flip summary-page-flip-${direction}`;
                turningPage.setAttribute('aria-hidden', 'true');
                turningPage.querySelector('[data-summary-content]').textContent = direction === 'previous' ? (pages[currentPage] || '') : oldText;
                turningPage.querySelector('[data-summary-navigation]')?.remove();
                previous.disabled = true;
                next.disabled = true;
                summary.append(turningPage);
                turningPage.addEventListener('animationend', () => {
                    if (direction === 'previous') content.textContent = pages[currentPage] || '';
                    turningPage.remove();
                    previous.disabled = currentPage === 0;
                    next.disabled = currentPage === pages.length - 1;
                }, { once: true });
            }
        };
        if (pages.length > 1) {
            navigation.classList.remove('hidden');
            navigation.classList.add('flex');
            showPage(0);
            previous.addEventListener('click', () => showPage(currentPage - 1, 'previous'));
            next.addEventListener('click', () => showPage(currentPage + 1, 'next'));
        }
    }

    trigger.addEventListener('click', () => {
        const isOpen = scene.classList.toggle('is-open');
        trigger.setAttribute('aria-expanded', String(isOpen));
        trigger.setAttribute('aria-label', isOpen ? 'Close book cover' : 'Open book to read its summary');
        if (summary) summary.setAttribute('aria-hidden', String(!isOpen));
        if (hint) hint.textContent = isOpen ? 'Book opened' : 'Tap the cover to open';
    });
});

const profileMenu = document.querySelector('[data-profile-menu]');
if (profileMenu) {
    const toggle = profileMenu.querySelector('summary');
    profileMenu.addEventListener('toggle', () => toggle.setAttribute('aria-expanded', String(profileMenu.open)));
    document.addEventListener('click', (event) => {
        if (profileMenu.open && !profileMenu.contains(event.target)) profileMenu.open = false;
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && profileMenu.open && !document.querySelector('dialog[open]')) {
            profileMenu.open = false;
            toggle.focus();
        }
    });
    profileMenu.addEventListener('focusout', (event) => {
        if (event.relatedTarget && !profileMenu.contains(event.relatedTarget)) profileMenu.open = false;
    });
}
