// One-shot handoff of a freshly-created booking from the Booking page to the
// standalone success page, so the normal flow skips a refetch. Direct visits
// / refreshes fall back to fetching by reference.
let pending = null;

export function setBooking(booking) {
    pending = booking;
}

export function takeBooking(reference) {
    if (pending && pending.reference === reference) {
        const b = pending;
        pending = null;
        return b;
    }
    return null;
}
