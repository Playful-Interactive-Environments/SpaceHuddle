/* eslint-disable @typescript-eslint/no-explicit-any*/

export interface Module {
  id: string;
  taskId: string;
  name: string;
  order: number;
  syncPublicParticipant: boolean;
  parameter: any;
  // set on the client from the module config (see ParticipantModuleContent)
  icon?: [string, string];
}
