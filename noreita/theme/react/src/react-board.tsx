import {useEffect, useState} from 'react';
import {createRoot} from 'react-dom/client';

type ImageData = {
  thumbnail_url: string;
  alt: string;
};

type Post = {
  id: number;
  author: string;
  subject: string;
  comment: string;
  url: string;
  created_at: string;
  image: ImageData | null;
  replies: Post[];
};

type Pagination = {
  page: number;
  total: number;
  total_pages: number;
};

type ThreadsResponse = {
  items: Post[];
  pagination: Pagination;
};

type Labels = Record<
  'loadFailed' | 'loading' | 'next' | 'pages' | 'previous' | 'replies' | 'threadCount', string
>;

const mount = document.getElementById('react-board');

/** Images are always local noReita assets; keep them on the page's origin. */
function localImageUrl(url: string): string {
  const parsed = new URL(url, window.location.href);
  return `${parsed.pathname}${parsed.search}${parsed.hash}`;
}

function localThreadUrl(id: number): string {
  return `?resno=${encodeURIComponent(String(id))}`;
}

function isThreadsResponse(value: unknown): value is ThreadsResponse {
  if (typeof value !== 'object' || value === null) return false;
  const response = value as Partial<ThreadsResponse>;
  return Array.isArray(response.items)
    && typeof response.pagination === 'object' && response.pagination !== null;
}

function Reply({reply}: {reply: Post}) {
  return <article className="react-reply">
    <div className="react-reply-meta">#{reply.id} {reply.author} · {reply.created_at}</div>
    <div className="react-comment">{reply.comment}</div>
    {reply.image !== null && <a href={localThreadUrl(reply.id)}><img className="react-thumbnail" src={localImageUrl(reply.image.thumbnail_url)} alt={reply.image.alt} loading="lazy" /></a>}
  </article>;
}

function Thread({thread, labels}: {thread: Post; labels: Labels}) {
  const title = thread.subject || `No.${thread.id}`;
  return <article className="react-thread">
    <div>
      <h2><a href={localThreadUrl(thread.id)}>{title}</a></h2>
      <div className="react-thread-meta">#{thread.id} {thread.author} · {thread.created_at}</div>
      <div className="react-comment">{thread.comment}</div>
    </div>
    {thread.image !== null && <a href={localThreadUrl(thread.id)}><img className="react-thumbnail" src={localImageUrl(thread.image.thumbnail_url)} alt={thread.image.alt} loading="lazy" /></a>}
    {thread.replies.length > 0 && <section className="react-replies" aria-label={labels.replies}>
      {thread.replies.map((reply) => <Reply key={reply.id} reply={reply} />)}
    </section>}
  </article>;
}

function App({apiUrl, labels}: {apiUrl: string; labels: Labels}) {
  const [page, setPage] = useState(1);
  const [result, setResult] = useState<ThreadsResponse | null>(null);
  const [failed, setFailed] = useState(false);

  useEffect(() => {
    const controller = new AbortController();
    setFailed(false);
    setResult(null);
    fetch(`${apiUrl}?mode=threads&page=${page}`, {
      credentials: 'same-origin', signal: controller.signal, headers: {Accept: 'application/json'},
    })
      .then((response) => response.ok ? response.json() : Promise.reject(new Error(`HTTP ${response.status}`)))
      .then((data: unknown) => {
        if (!isThreadsResponse(data)) throw new Error('Invalid API response');
        setResult(data);
      })
      .catch((reason: unknown) => {
        if (!(reason instanceof DOMException && reason.name === 'AbortError')) {
          setFailed(true);
        }
      });
    return () => controller.abort();
  }, [apiUrl, page]);

  if (failed) return <p className="react-error" role="alert">{labels.loadFailed}</p>;
  if (result === null) return <p>{labels.loading}</p>;
  const {items, pagination} = result;
  return <>
    <p>{labels.threadCount.replace('{count}', String(pagination.total))}</p>
    <section className="react-board-list">{items.map((thread) => <Thread key={thread.id} thread={thread} labels={labels} />)}</section>
    <nav className="react-pagination" aria-label={labels.pages}>
      <button type="button" disabled={pagination.page <= 1} onClick={() => setPage(page - 1)}>{labels.previous}</button>
      <span>{pagination.page} / {pagination.total_pages}</span>
      <button type="button" disabled={pagination.page >= pagination.total_pages} onClick={() => setPage(page + 1)}>{labels.next}</button>
    </nav>
  </>;
}

if (mount !== null && mount.dataset.apiUrl !== undefined && mount.dataset.labels !== undefined) {
  createRoot(mount).render(<App apiUrl={mount.dataset.apiUrl} labels={JSON.parse(mount.dataset.labels) as Labels} />);
}
