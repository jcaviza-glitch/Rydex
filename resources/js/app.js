import Alpine from 'alpinejs';
import chart from './charts';
import publicBooking from './public-booking';
import reservationForm from './reservation-form';

window.Alpine = Alpine;

Alpine.data('reservationForm', reservationForm);
Alpine.data('publicBooking', publicBooking);
Alpine.data('chart', chart);

Alpine.start();
