-- Critical Performance Indexes for Listing Report
-- Run this script FIRST for immediate performance improvement

-- Drop existing indexes if they exist (to avoid conflicts)
DROP INDEX IF EXISTS idx_user_status ON user;
DROP INDEX IF EXISTS idx_user_email ON user;
DROP INDEX IF EXISTS idx_listing_cost_email ON listing_cost_1;
DROP INDEX IF EXISTS idx_listing_cost_portal ON listing_cost_1;
DROP INDEX IF EXISTS idx_deal_internal_share_agentID ON deal_internal_share;
DROP INDEX IF EXISTS idx_deal_id ON deal;

-- Create critical indexes for immediate performance boost
CREATE INDEX idx_user_status ON user(status);
CREATE INDEX idx_user_email ON user(email);
CREATE INDEX idx_listing_cost_email ON listing_cost_1(email);
CREATE INDEX idx_listing_cost_portal ON listing_cost_1(portal);
CREATE INDEX idx_deal_internal_share_agentID ON deal_internal_share(agentID);
CREATE INDEX idx_deal_id ON deal(id);

-- Create composite indexes for common query patterns
CREATE INDEX idx_user_email_status ON user(email, status);
CREATE INDEX idx_listing_cost_email_portal ON listing_cost_1(email, portal);
CREATE INDEX idx_deal_lead_source ON deal(lead_source);

-- Update table statistics
ANALYZE TABLE user;
ANALYZE TABLE listing_cost_1;
ANALYZE TABLE deal_internal_share;
ANALYZE TABLE deal;

-- Show created indexes
SHOW INDEX FROM user WHERE Key_name LIKE 'idx_%';
SHOW INDEX FROM listing_cost_1 WHERE Key_name LIKE 'idx_%';
SHOW INDEX FROM deal_internal_share WHERE Key_name LIKE 'idx_%';
SHOW INDEX FROM deal WHERE Key_name LIKE 'idx_%';
