import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AgentlistingComponent } from './agentlisting.component';

describe('AgentlistingComponent', () => {
  let component: AgentlistingComponent;
  let fixture: ComponentFixture<AgentlistingComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ AgentlistingComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(AgentlistingComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
