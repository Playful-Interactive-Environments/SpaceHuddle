interface ApiResponse {
  message?: string;
  accessToken?: string;
  tokenType?: string;
  expiresIn?: string;
  // eslint-disable-next-line @typescript-eslint/no-explicit-any
  parameter: any;
}

export default ApiResponse;
