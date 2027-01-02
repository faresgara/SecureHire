import { Controller } from '@hotwired/stimulus';

// Adds and removes target rows in the booking form. Without JavaScript, the form still accepts one target.
export default class extends Controller {
    static targets = ['list', 'row', 'template'];

    connect() {
        this.index = this.rowTargets.length;
    }

    add() {
        // The template comes from our own server and holds no user data. Only its row number changes.
        const html = this.templateTarget.innerHTML.replaceAll('__name__', String(this.index++));
        this.listTarget.insertAdjacentHTML('beforeend', html);
        this.rowTargets.at(-1).querySelector('select').focus();
    }

    remove(event) {
        event.target.closest('[data-targets-target="row"]').remove();
        this.element.querySelector('[data-action="targets#add"]').focus();
    }
}
