-- PHP password_hash() output needs more than the current VARCHAR(20) capacity.
ALTER TABLE users MODIFY password VARCHAR(255) NOT NULL;
