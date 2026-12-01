import { Controller } from '@hotwired/stimulus';

/*
 * Rafraîchit périodiquement la page via Turbo (visite de la même URL, morphée).
 * Le rafraîchissement est suspendu pendant l'envoi d'un formulaire pour ne pas
 * interrompre une action en cours (ex. faire avancer un plat).
 */
export default class extends Controller {
    static values = { interval: Number };

    connect() {
        this.busy = false;
        this.onSubmitStart = () => { this.busy = true; };
        this.onSubmitEnd = () => { this.busy = false; };
        document.addEventListener('turbo:submit-start', this.onSubmitStart);
        document.addEventListener('turbo:submit-end', this.onSubmitEnd);

        this.timer = window.setInterval(() => {
            if (this.busy || document.hidden) {
                return;
            }
            if (window.Turbo) {
                window.Turbo.visit(window.location.href, { action: 'replace' });
            } else {
                window.location.reload();
            }
        }, this.intervalValue || 5000);
    }

    disconnect() {
        window.clearInterval(this.timer);
        document.removeEventListener('turbo:submit-start', this.onSubmitStart);
        document.removeEventListener('turbo:submit-end', this.onSubmitEnd);
    }
}
