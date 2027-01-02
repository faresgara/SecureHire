import { Controller } from '@hotwired/stimulus';
import { Modal } from 'bootstrap';

// Asks for confirmation before submitting a form. Without JavaScript, the form is simply submitted.
export default class extends Controller {
    static values = { message: String, label: { type: String, default: 'Delete' } };

    ask(event) {
        if (this.confirmed) {
            return;
        }
        event.preventDefault();

        const element = document.getElementById('confirm-modal');
        const modal = Modal.getOrCreateInstance(element);
        // textContent, never innerHTML: the message contains names typed by users.
        element.querySelector('[data-confirm-message]').textContent = this.messageValue;
        const accept = element.querySelector('[data-confirm-accept]');
        accept.textContent = this.labelValue;
        accept.onclick = () => {
            this.confirmed = true;
            modal.hide();
            this.element.requestSubmit();
        };
        // The focus must leave the dialog before it is hidden from screen readers.
        element.addEventListener('hide.bs.modal', () => document.activeElement?.blur(), { once: true });
        modal.show();
    }
}
