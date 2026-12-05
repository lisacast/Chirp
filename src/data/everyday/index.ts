// Everyday, search-led articles (added 2026-12-05): what people actually type into search,
// answered in plain words. Four everyday sections plus DBT search topics in Foundations.
import type { Article } from "../articles";
import { HARD_MOMENTS } from "./hardMoments";
import { OVERTHINKING } from "./overthinking";
import { PEOPLE } from "./people";
import { KINDNESS } from "./kindness";
import { DBT_SEARCHES } from "./dbtSearches";

export const EVERYDAY: Article[] = [...HARD_MOMENTS, ...OVERTHINKING, ...PEOPLE, ...KINDNESS, ...DBT_SEARCHES];
