import mitt, { Emitter, EventType } from 'mitt';

// app wide event bus; also available in components as this.eventBus
const eventBus: Emitter<Record<EventType, unknown>> = mitt();

export default eventBus;
