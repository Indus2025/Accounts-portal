import { ComponentFixture, TestBed } from '@angular/core/testing';

import { LeadtimelineComponent } from './leadtimeline.component';

describe('LeadtimelineComponent', () => {
  let component: LeadtimelineComponent;
  let fixture: ComponentFixture<LeadtimelineComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ LeadtimelineComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(LeadtimelineComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
