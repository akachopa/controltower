export type Option = {
    value: string;
    label: string;
};

export type ProjectListItem = {
    id: string;
    name: string;
    category_label: string;
    stage_label: string;
    lane: string;
    health: string;
    primary_next_action: { title: string } | null;
    tracked_net_monthly: number | null;
    potential_mrr: number | null;
    waiting: { waiting_for_name: string } | null;
    last_activity_at: string | null;
    priority_score: number | null;
};

export type PriorityCard = {
    project_id: string;
    project_name: string;
    project_slug: string;
    action_id: string | null;
    lane: string;
    lane_label: string;
    stage: string;
    health: string;
    health_reason: string | null;
    title: string | null;
    why_now: string[];
    revenue_context: string | null;
    tracked_net_monthly: number | null;
    potential_mrr: number | null;
    due_at: string | null;
    effort: string | null;
    effort_label: string | null;
    priority_score: number;
    cash_proximity: number;
};

export type WaitingCard = {
    id: string;
    project_id: string;
    project_name: string | null;
    waiting_for_type: string;
    waiting_for_type_label: string;
    waiting_for_name: string;
    waiting_since: string;
    last_contact_at: string | null;
    next_followup_at: string | null;
    expected_response_at: string | null;
    followup_count: number;
    stale_after_days: number;
    status: string;
    status_label: string;
    age_days: number;
    is_follow_up_due: boolean;
    is_stale: boolean;
};

export type Kpis = {
    active_mrr: number;
    potential_mrr: number;
    weighted_potential_mrr: number;
    receivable: number | null;
    collected_this_month: number;
    waiting_due?: number;
    active_mrr_formatted: string;
    potential_mrr_formatted: string;
    weighted_potential_mrr_formatted: string;
    receivable_formatted: string;
    collected_this_month_formatted: string;
};
