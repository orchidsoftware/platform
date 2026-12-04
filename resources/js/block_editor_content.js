const INLINE_TAGS = new Set([
  "A",
  "B",
  "BR",
  "CODE",
  "EM",
  "I",
  "S",
  "STRONG",
  "U",
]);

const ASCII_SPACE = 32;
const ASCII_DELETE = 127;

/**
 * Converts an optional document value to display text.
 *
 * @param {unknown} [value] - The optional document value to represent as text.
 * @returns {string} - The string representation, or an empty string for a missing value.
 */
export function asText(value = "") {
  return value === null ? "" : String(value);
}

/**
 * Serializes plain text for use in HTML markup.
 *
 * @param {unknown} value - The text or value being placed in HTML markup.
 * @returns {string} - Serializes plain text for use in HTML markup.
 */
export function escapeHtml(value) {
  const element = document.createElement("div");
  element.textContent = asText(value);

  return element.getHTML();
}

/**
 * Serializes a trusted attribute name and its value using the browser's HTML serializer.
 *
 * @param {string} name - The attribute name from the editor template.
 * @param {unknown} value - The value to place inside the attribute.
 * @returns {string} - A complete quoted HTML attribute.
 */
export function htmlAttribute(name, value) {
  const element = document.createElement("span");
  element.setAttribute(name, asText(value));

  return element.outerHTML.slice("<span ".length, -"></span>".length);
}

/**
 * Preserves line breaks when converting plain text to inline markup.
 *
 * @param {string} text - The plain text supplied by the editor or form field.
 * @returns {string} - Preserves line breaks when converting plain text to inline markup.
 */
export function textToHtml(text) {
  return escapeHtml(text).replaceAll("\n", "<br>");
}

/**
 * Keeps the inline formatting supported by the block editor.
 *
 * @param {string} html - The markup to process before displaying it.
 * @returns {string} - Keeps the inline formatting supported by the block editor.
 */
export function sanitizeInlineHtml(html) {
  const template = document.createElement("template");
  template.innerHTML = asText(html);
  sanitizeChildren(template.content);

  return template.getHTML();
}

/**
 * Visits a snapshot of the sibling chain while nodes may be removed.
 *
 * @param {DocumentFragment | Element} parent - The fragment or element whose children are processed.
 */
function sanitizeChildren(parent) {
  for (let node = parent.firstChild; node;) {
    const next = node.nextSibling;
    sanitizeChild(node);
    node = next;
  }
}

/**
 * Removes unsupported nodes while preserving their text descendants.
 *
 * @param {Node} node - The current inline node under the document fragment.
 */
function sanitizeChild(node) {
  if (node.nodeType === Node.TEXT_NODE) {
    return;
  }

  if (node.nodeType !== Node.ELEMENT_NODE) {
    node.remove();

    return;
  }

  sanitizeChildren(node);

  if (!INLINE_TAGS.has(node.tagName)) {
    node.replaceWith(...node.childNodes);

    return;
  }

  sanitizeAttributes(node);
}

/**
 * Keeps only link destinations and adds safe external link attributes.
 *
 * @param {HTMLElement} element - The element associated with the current operation.
 */
function sanitizeAttributes(element) {
  for (const name of element.getAttributeNames()) {
    if (element.tagName === "A" && name === "href") {
      const href = safeHref(element.getAttribute(name));

      if (href !== null) {
        element.setAttribute(name, href);
        continue;
      }

      element.removeAttribute(name);
      continue;
    }

    element.removeAttribute(name);
  }

  if (element.tagName !== "A") {
    return;
  }

  element.setAttribute("rel", "noopener noreferrer");
  element.setAttribute("target", "_blank");
}

/**
 * Normalizes a user-entered link and rejects unsupported destinations.
 *
 * @param {string} value - The value supplied by the current field or editing action.
 * @returns {string | null} - Normalizes a user-entered link and rejects unsupported destinations.
 */
export function linkUrl(value) {
  const url = asText(value).trim();

  if (!url || hasUrlWhitespace(url)) {
    return null;
  }

  if (/^[a-z][a-z\d+.-]*:|^[/#]/i.test(url)) {
    return safeHref(url);
  }

  return safeHref(`https://${url}`);
}

/**
 * Detects spaces and ASCII control characters inside a URL.
 *
 * @param {string} value - The value supplied by the current field or editing action.
 * @returns {boolean} - Whether the current state satisfies the check.
 */
function hasUrlWhitespace(value) {
  for (const character of value) {
    const code = character.codePointAt(0);

    if (code <= ASCII_SPACE || code === ASCII_DELETE) {
      return true;
    }
  }

  return false;
}

/**
 * Allows only the link destinations supported in rich text.
 *
 * @param {string} value - The value supplied by the current field or editing action.
 * @returns {string | null} - The normalized URL if accepted, otherwise null.
 */
function safeHref(value) {
  const href = asText(value).trim();

  if (hasUrlWhitespace(href) || href.includes("\\")) {
    return null;
  }

  const isAccepted = href === "" || /^(https?:\/\/|mailto:|tel:|\/(?!\/)|#)/i.test(href);

  return isAccepted ? href : null;
}

/**
 * Accepts web URLs and site-relative paths for image previews.
 *
 * @param {string} value - The value supplied by the current field or editing action.
 * @returns {string | null} - Web URLs and site-relative paths for image previews.
 */
export function imageSource(value) {
  const source = safeHref(value);
  const accepted = source && /^(https?:\/\/|\/)/i.test(source);

  return accepted ? source : null;
}

/**
 * Creates a restricted iframe for a supported video URL.
 *
 * @param {string} url - The URL supplied to the current operation.
 * @returns {string} - A restricted iframe for a supported video URL.
 */
export function embedHtml(url) {
  const source = embedSource(url);

  if (!source) {
    return "";
  }

  return `
    <iframe
      ${htmlAttribute("src", source)}
      loading="lazy"
      title="Embedded video"
      referrerpolicy="strict-origin-when-cross-origin"
      sandbox="allow-scripts allow-same-origin allow-presentation"
      allowfullscreen
      allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share">
    </iframe>
  `;
}

/**
 * Maps YouTube and Vimeo URLs to their hosted player URLs.
 *
 * @param {string} url - The URL supplied to the current operation.
 * @returns {string | null} - The player URL if the provider and video identifier are recognized.
 */
function embedSource(url) {
  const href = linkUrl(url);

  if (!URL.canParse(href)) {
    return null;
  }

  const parsed = new URL(href);
  const host = parsed.hostname.replace(/^www\./, "");

  const isWebProtocol = [
    "https:",
    "http:",
  ].includes(parsed.protocol);

  if (!isWebProtocol || parsed.username || parsed.password) {
    return null;
  }

  if (
    [
      "youtu.be",
      "youtube.com",
      "m.youtube.com",
    ].includes(host)
  ) {
    const id = youtubeId(parsed, host);

    return /^[a-zA-Z0-9_-]{11}$/.test(id ?? "") ? `https://www.youtube.com/embed/${id}` : null;
  }

  if (host === "vimeo.com") {
    const id = parsed.pathname.split("/").find(Boolean);

    return /^\d+$/.test(id ?? "") ? `https://player.vimeo.com/video/${id}` : null;
  }

  return null;
}

/**
 * Extracts the video identifier from a supported YouTube path.
 *
 * @param {URL} url - The parsed YouTube URL.
 * @param {string} host - The normalized hostname of the approved video provider.
 * @returns {string | null} - Extracts the video identifier from a supported YouTube path.
 */
function youtubeId(url, host) {
  if (host === "youtu.be") {
    return url.pathname.slice(1);
  }

  if (url.pathname === "/watch") {
    return url.searchParams.get("v");
  }

  const match = /^\/(?:embed|shorts)\/([^/]*)/.exec(url.pathname);

  return match?.[1] ?? null;
}
