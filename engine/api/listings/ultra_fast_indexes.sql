-- Ultra-Fast Performance Indexes for Listing Report
-- Run this script to optimize database performance

-- User table indexes
CREATE INDEX IF NOT EXISTS idx_user_status ON user(status);
CREATE INDEX IF NOT EXISTS idx_user_email ON user(email);
CREATE INDEX IF NOT EXISTS idx_user_userID ON user(userID);
CREATE INDEX IF NOT EXISTS idx_user_name_search ON user(first_name, last_name);
CREATE INDEX IF NOT EXISTS idx_user_phone ON user(phone);

-- Listing cost table indexes
CREATE INDEX IF NOT EXISTS idx_listing_cost_email ON listing_cost_1(email);
CREATE INDEX IF NOT EXISTS idx_listing_cost_portal ON listing_cost_1(portal);
CREATE INDEX IF NOT EXISTS idx_listing_cost_dated ON listing_cost_1(dated);
CREATE INDEX IF NOT EXISTS idx_listing_cost_portal_dated ON listing_cost_1(portal, dated);
CREATE INDEX IF NOT EXISTS idx_listing_cost_email_portal ON listing_cost_1(email, portal);
CREATE INDEX IF NOT EXISTS idx_listing_cost_email_dated ON listing_cost_1(email, dated);

-- Deal internal share table indexes
CREATE INDEX IF NOT EXISTS idx_deal_internal_share_agentID ON deal_internal_share(agentID);
CREATE INDEX IF NOT EXISTS idx_deal_internal_share_dealID ON deal_internal_share(dealID);

-- Deal table indexes
CREATE INDEX IF NOT EXISTS idx_deal_id ON deal(id);
CREATE INDEX IF NOT EXISTS idx_deal_lead_source ON deal(lead_source);
CREATE INDEX IF NOT EXISTS idx_deal_deal_date ON deal(deal_date);
CREATE INDEX IF NOT EXISTS idx_deal_lead_source_date ON deal(lead_source, deal_date);

-- Deal accounts calc table indexes
CREATE INDEX IF NOT EXISTS idx_deal_accounts_calc_dealID ON deal_accounts_calc(dealID);

-- Composite indexes for common query patterns
CREATE INDEX IF NOT EXISTS idx_user_listing_cost ON user(email, status);
CREATE INDEX IF NOT EXISTS idx_listing_cost_aggregation ON listing_cost_1(email, portal, dated);
CREATE INDEX IF NOT EXISTS idx_deal_aggregation ON deal(lead_source, deal_date);

-- Performance optimization indexes
CREATE INDEX IF NOT EXISTS idx_user_active ON user(userID, status, email) WHERE status <> 'DEA';
CREATE INDEX IF NOT EXISTS idx_listing_cost_active ON listing_cost_1(email, portal, dated, total_published, leads, listing_cost, credit_used);
CREATE INDEX IF NOT EXISTS idx_deal_active ON deal(id, lead_source, purchase_price, gross_commission, deal_date);

-- Statistics update (run after creating indexes)
ANALYZE TABLE user;
ANALYZE TABLE listing_cost_1;
ANALYZE TABLE deal_internal_share;
ANALYZE TABLE deal;
ANALYZE TABLE deal_accounts_calc;

-- Show index information
SHOW INDEX FROM user;
SHOW INDEX FROM listing_cost_1;
SHOW INDEX FROM deal_internal_share;
SHOW INDEX FROM deal;
SHOW INDEX FROM deal_accounts_calc;
