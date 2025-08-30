-- Database Optimization Script for Listing Report Performance
-- Run this script to add necessary indexes for better query performance

-- Indexes for listing_cost_1 table
CREATE INDEX IF NOT EXISTS idx_listing_cost_1_email ON listing_cost_1(email);
CREATE INDEX IF NOT EXISTS idx_listing_cost_1_portal ON listing_cost_1(portal);
CREATE INDEX IF NOT EXISTS idx_listing_cost_1_dated ON listing_cost_1(dated);
CREATE INDEX IF NOT EXISTS idx_listing_cost_1_email_portal ON listing_cost_1(email, portal);
CREATE INDEX IF NOT EXISTS idx_listing_cost_1_email_dated ON listing_cost_1(email, dated);
CREATE INDEX IF NOT EXISTS idx_listing_cost_1_portal_dated ON listing_cost_1(portal, dated);

-- Indexes for user table
CREATE INDEX IF NOT EXISTS idx_user_email ON user(email);
CREATE INDEX IF NOT EXISTS idx_user_status ON user(status);
CREATE INDEX IF NOT EXISTS idx_user_userID ON user(userID);
CREATE INDEX IF NOT EXISTS idx_user_first_name ON user(first_name);
CREATE INDEX IF NOT EXISTS idx_user_last_name ON user(last_name);

-- Indexes for deal table
CREATE INDEX IF NOT EXISTS idx_deal_id ON deal(id);
CREATE INDEX IF NOT EXISTS idx_deal_lead_source ON deal(lead_source);
CREATE INDEX IF NOT EXISTS idx_deal_deal_date ON deal(deal_date);
CREATE INDEX IF NOT EXISTS idx_deal_lead_source_date ON deal(lead_source, deal_date);

-- Indexes for deal_internal_share table
CREATE INDEX IF NOT EXISTS idx_deal_internal_share_dealID ON deal_internal_share(dealID);
CREATE INDEX IF NOT EXISTS idx_deal_internal_share_agentID ON deal_internal_share(agentID);
CREATE INDEX IF NOT EXISTS idx_deal_internal_share_agent_deal ON deal_internal_share(agentID, dealID);

-- Indexes for deal_accounts_calc table
CREATE INDEX IF NOT EXISTS idx_deal_accounts_calc_dealID ON deal_accounts_calc(dealID);

-- Composite indexes for better join performance
CREATE INDEX IF NOT EXISTS idx_listing_cost_1_email_portal_dated ON listing_cost_1(email, portal, dated);
CREATE INDEX IF NOT EXISTS idx_deal_internal_share_agent_deal_date ON deal_internal_share(agentID, dealID);

-- Index for user_access_log table
CREATE INDEX IF NOT EXISTS idx_user_access_log_token ON user_access_log(token);
CREATE INDEX IF NOT EXISTS idx_user_access_log_userID ON user_access_log(userID);

-- Analyze tables to update statistics
ANALYZE TABLE listing_cost_1;
ANALYZE TABLE user;
ANALYZE TABLE deal;
ANALYZE TABLE deal_internal_share;
ANALYZE TABLE deal_accounts_calc;
ANALYZE TABLE user_access_log;
