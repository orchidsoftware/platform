/**
 * Uploads a file to the Orchid file endpoint.
 *
 * @param {string} url - Upload endpoint URL.
 * @param {File} file - File selected by the user.
 * @param {{field?: string, data?: object}} [options] - The file field name and extra multipart fields.
 * @returns {Promise<object>} - Completion of the asynchronous operation.
 */
export async function uploadFile(url, file, options = {}) {
  const form = new FormData();
  const field = options.field ?? "file";
  const data = options.data ?? {};

  form.append(field, file);

  for (const [
    key,
    value,
  ] of Object.entries(data)) {
    if (
      ![
        undefined,
        null,
        "",
      ].includes(value)
    ) {
      form.append(key, value);
    }
  }

  const response = await axios.post(url, form);

  return response.data;
}
