import { onMounted, reactive, ref } from 'vue';
import { getClientDetailsByUuid, listClients } from '@modules/client/services/clientApi.js';
import { getCarDetailsByUuid, listCars } from '@modules/car/services/carApi.js';

const MAX_PER_PAGE = 100;

function carLabelOf(car) {
    return `${car.licensePlate} · ${car.brandName} ${car.carModelName}`;
}

export function useRentalLookups() {
    const clients = ref([]);
    const cars = ref([]);
    const clientNames = reactive({});
    const carLabels = reactive({});
    const pendingLookups = new Set();

    function rememberClients(clientList) {
        clientList.forEach((client) => {
            clientNames[client.uuid] = client.name;
        });
    }

    function rememberCars(carList) {
        carList.forEach((car) => {
            carLabels[car.uuid] = carLabelOf(car);
        });
    }

    function loadLookups() {
        return Promise.all([
            listClients({ page: 1, perPage: MAX_PER_PAGE }).then((response) => {
                clients.value = response.data.data;
                rememberClients(clients.value);
            }),
            listCars({ page: 1, perPage: MAX_PER_PAGE }).then((response) => {
                cars.value = response.data.data;
                rememberCars(cars.value);
            }),
        ]).catch((error) => {
            console.error(error);
        });
    }

    function lookupOnce(key, fetchMissing) {
        if (pendingLookups.has(key)) {
            return;
        }

        pendingLookups.add(key);
        fetchMissing().catch((error) => console.error(error));
    }

    function clientName(uuid) {
        if (!clientNames[uuid]) {
            lookupOnce(`client:${uuid}`, () => getClientDetailsByUuid(uuid)
                .then((response) => rememberClients([response.data.data])));
        }

        return clientNames[uuid] ?? '…';
    }

    function carLabel(uuid) {
        if (!carLabels[uuid]) {
            lookupOnce(`car:${uuid}`, () => getCarDetailsByUuid(uuid)
                .then((response) => rememberCars([response.data.data])));
        }

        return carLabels[uuid] ?? '…';
    }

    onMounted(loadLookups);

    return { clients, cars, clientName, carLabel, carLabelOf };
}
