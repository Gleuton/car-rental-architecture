import { vi } from 'vitest';
import { Modal } from 'bootstrap';

export function openBootstrapModal(id = '') {
    const modalElement = document.createElement('div');
    modalElement.className = 'modal show';
    modalElement.id = id;
    document.body.append(modalElement);
    const modal = new Modal(modalElement);
    vi.spyOn(modal, 'hide').mockImplementation(() => {});

    return modal;
}
