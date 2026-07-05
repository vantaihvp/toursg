/**
 * Lightweight, Yoast-inspired SEO & readability analysis — pure functions that
 * take the current editor state and return colour-coded checks plus a 0–100
 * score. Everything runs client-side, live, exactly like Yoast's meta box.
 */

const strip = (s) => (s || '').toString();
const lower = (s) => strip(s).toLowerCase().trim();

function countWords(text) {
    const t = strip(text).trim();
    if (!t) return 0;
    return t.split(/\s+/).filter(Boolean).length;
}

function countSentences(text) {
    const t = strip(text).trim();
    if (!t) return 0;
    return t.split(/[.!?]+/).map((s) => s.trim()).filter(Boolean).length;
}

function includesKeyword(haystack, keyword) {
    const k = lower(keyword);
    if (!k) return false;
    return lower(haystack).includes(k);
}

// status: 'good' | 'ok' | 'bad'
const check = (status, text) => ({ status, text });

/**
 * @param {{ keyword, seoTitle, slug, metaDescription, content }} input
 */
export function analyzeSeo(input) {
    const keyword = lower(input.keyword);
    const title = strip(input.seoTitle);
    const slug = strip(input.slug);
    const desc = strip(input.metaDescription);
    const content = strip(input.content);
    const words = countWords(content);
    const checks = [];

    // Keyphrase presence
    if (!keyword) {
        checks.push(check('bad', 'Chưa đặt từ khoá chính (focus keyphrase).'));
    } else {
        checks.push(check('good', `Đã đặt từ khoá chính: “${input.keyword}”.`));
    }

    // Keyphrase in SEO title
    if (keyword) {
        checks.push(
            includesKeyword(title, keyword)
                ? check('good', 'Từ khoá xuất hiện trong tiêu đề SEO.')
                : check('bad', 'Từ khoá KHÔNG có trong tiêu đề SEO.'),
        );
    }

    // Keyphrase in meta description
    if (keyword) {
        checks.push(
            includesKeyword(desc, keyword)
                ? check('good', 'Từ khoá xuất hiện trong meta description.')
                : check('bad', 'Từ khoá KHÔNG có trong meta description.'),
        );
    }

    // Keyphrase in slug
    if (keyword) {
        checks.push(
            includesKeyword(slug.replace(/-/g, ' '), keyword)
                ? check('good', 'Từ khoá xuất hiện trong đường dẫn (slug).')
                : check('ok', 'Từ khoá không có trong slug — nên thêm nếu hợp lý.'),
        );
    }

    // Keyphrase in content
    if (keyword) {
        const count = content ? (lower(content).match(new RegExp(keyword.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g')) || []).length : 0;
        if (count === 0) checks.push(check('bad', 'Từ khoá chưa xuất hiện trong nội dung.'));
        else if (count === 1) checks.push(check('ok', 'Từ khoá xuất hiện 1 lần trong nội dung.'));
        else checks.push(check('good', `Từ khoá xuất hiện ${count} lần trong nội dung.`));
    }

    // SEO title length
    const tl = title.length;
    if (tl === 0) checks.push(check('bad', 'Chưa có tiêu đề SEO.'));
    else if (tl < 30) checks.push(check('ok', `Tiêu đề SEO hơi ngắn (${tl} ký tự). Nên 40–60.`));
    else if (tl <= 60) checks.push(check('good', `Độ dài tiêu đề SEO tốt (${tl} ký tự).`));
    else checks.push(check('bad', `Tiêu đề SEO quá dài (${tl} ký tự) — sẽ bị cắt trên Google.`));

    // Meta description length
    const dl = desc.length;
    if (dl === 0) checks.push(check('bad', 'Chưa có meta description.'));
    else if (dl < 120) checks.push(check('ok', `Meta description hơi ngắn (${dl} ký tự). Nên 120–156.`));
    else if (dl <= 156) checks.push(check('good', `Độ dài meta description tốt (${dl} ký tự).`));
    else checks.push(check('bad', `Meta description quá dài (${dl} ký tự) — sẽ bị cắt.`));

    // Slug
    if (!slug) checks.push(check('bad', 'Chưa có slug.'));
    else if (slug.length > 60) checks.push(check('ok', 'Slug hơi dài — nên ngắn gọn.'));
    else checks.push(check('good', 'Slug ngắn gọn, thân thiện SEO.'));

    // Content length
    if (words < 30) checks.push(check('bad', `Nội dung khá ngắn (${words} từ). Nên viết nhiều hơn.`));
    else if (words < 100) checks.push(check('ok', `Nội dung ${words} từ — có thể chi tiết hơn.`));
    else checks.push(check('good', `Nội dung đủ dài (${words} từ).`));

    return summarize(checks);
}

/**
 * @param {{ content, metaDescription }} input
 */
export function analyzeReadability(input) {
    const content = strip(input.content);
    const words = countWords(content);
    const sentences = countSentences(content);
    const avg = sentences ? words / sentences : 0;
    const checks = [];

    if (words < 20) checks.push(check('bad', 'Nội dung quá ngắn để đánh giá độ dễ đọc.'));
    else checks.push(check('good', `Nội dung có ${words} từ.`));

    if (sentences === 0) checks.push(check('bad', 'Chưa có câu văn nào.'));
    else if (avg > 20) checks.push(check('ok', `Câu hơi dài (trung bình ${avg.toFixed(0)} từ/câu).`));
    else checks.push(check('good', `Độ dài câu tốt (trung bình ${avg.toFixed(0)} từ/câu).`));

    checks.push(
        strip(input.metaDescription).length > 0
            ? check('good', 'Đã có đoạn mô tả tóm tắt.')
            : check('ok', 'Nên thêm mô tả tóm tắt.'),
    );

    return summarize(checks);
}

function summarize(checks) {
    const weight = { good: 2, ok: 1, bad: 0 };
    const max = checks.length * 2;
    const got = checks.reduce((s, c) => s + weight[c.status], 0);
    const score = max ? Math.round((got / max) * 100) : 0;
    let rating = 'bad';
    if (score >= 70) rating = 'good';
    else if (score >= 40) rating = 'ok';
    return { score, rating, checks };
}

export const ratingMeta = {
    good: { label: 'Tốt', dot: 'bg-emerald-500', text: 'text-emerald-600', stroke: 'stroke-emerald-500' },
    ok: { label: 'Ổn', dot: 'bg-amber-500', text: 'text-amber-600', stroke: 'stroke-amber-500' },
    bad: { label: 'Cần cải thiện', dot: 'bg-rose-500', text: 'text-rose-600', stroke: 'stroke-rose-500' },
};
