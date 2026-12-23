/** State of a session in the overview, in the order in which the groups are shown. */
enum SessionState {
  RUNNING = 'running',
  PLANNED = 'planned',
  TEMPLATE = 'template',
  FINISHED = 'finished',
  EXPIRED = 'expired',
}

export default SessionState;
